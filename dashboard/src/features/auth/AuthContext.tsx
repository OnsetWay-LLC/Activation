import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react'
import { api, getToken, setToken, unwrap } from '@/lib/api'

/*
| مطابق حرفياً لـ App\ProjectAdmin\Resources\Auth\AdminResource.
|
| انتبه: role_name بيحمل role_key مش اسم الدور المعروض — تسمية الحقل
| في الباك إند مضلّلة، بس القيمة هي المفتاح ('super_admin' وهكذا).
|
| وما في permissions هون. شوف تعليق can() تحت.
*/
export type AdminUser = {
  id: number
  name: string
  email: string
  role_name: string | null
  status: string
  last_login_at: string | null
}

type AuthValue = {
  user: AdminUser | null
  loading: boolean
  login: (email: string, password: string, persist?: boolean) => Promise<void>
  logout: () => Promise<void>
  can: (permission: string) => boolean
  isSuperAdmin: boolean
}

const AuthContext = createContext<AuthValue | null>(null)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<AdminUser | null>(null)
  const [loading, setLoading] = useState(true)

  const loadMe = useCallback(async () => {
    if (!getToken()) {
      setUser(null)
      setLoading(false)
      return
    }

    try {
      const { data } = await api.get('/admin/auth/me')
      setUser(unwrap<AdminUser>(data))
    } catch {
      setToken(null)
      setUser(null)
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void loadMe()
  }, [loadMe])

  /*
  | الـ interceptor في lib/api بيطلق هالحدث لما يفشل الـ refresh.
  | بننظّف الحالة هون بدل ما نكسر التطبيق بإعادة تحميل قسرية.
  */
  useEffect(() => {
    const onExpired = () => {
      setToken(null)
      setUser(null)
    }
    window.addEventListener('auth:expired', onExpired)
    return () => window.removeEventListener('auth:expired', onExpired)
  }, [])

  const login = useCallback(
    async (email: string, password: string, persist = true) => {
      const { data } = await api.post('/admin/auth/login', { email, password })
      const token = unwrap<{ access_token: string }>(data).access_token
      setToken(token, persist)
      setLoading(true)
      await loadMe()
    },
    [loadMe],
  )

  const logout = useCallback(async () => {
    try {
      await api.post('/admin/auth/logout')
    } catch {
      /* التوكن ممكن يكون منتهي أصلاً — منكمل التنظيف محلياً */
    }
    setToken(null)
    setUser(null)
  }, [])

  /*
  |--------------------------------------------------------------------------
  | Permission Check
  |--------------------------------------------------------------------------
  |
  | GET /admin/auth/me بيرجّع AdminResource، وهو ما بيحتوي قائمة صلاحيات
  | — بس id و name و email و role_name و status و last_login_at.
  |
  | فالمعلومة الوحيدة المتاحة هي الدور:
  |   super_admin  → AdminUser::hasAdminPermission بترجّع true دايماً
  |   غير هيك      → الصلاحيات من الدور أو مباشرة، وما في نقطة بتعرضها
  |
  | لهيك can() بترجّع true للأدوار غير السوبر كمان: عرض زر ما يملك
  | صلاحيته بيعطيه 403 واضح عند الضغط، بينما إخفاء كل شي بيخلّي اللوحة
  | تبين فاضية لأدمن شرعي — وهاد أسوأ بكثير.
  |
  | الباك إند بيضل هو الحارس الحقيقي على كل طلب. هاي للعرض فقط.
  |
  | الحل الصحيح: إضافة permissions لـ AdminResource. إضافة حقل جديد
  | ما بتكسر أي مستهلك حالي.
  |
  */
  const can = useCallback(
    (_permission: string) => {
      if (!user) return false
      return true
    },
    [user],
  )

  /** true فقط للسوبر أدمن — للحالات اللي فعلاً بتحتاج يقين. */
  const isSuperAdmin = user?.role_name === 'super_admin'

  return (
    <AuthContext.Provider value={{ user, loading, login, logout, can, isSuperAdmin }}>
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth(): AuthValue {
  const ctx = useContext(AuthContext)
  if (!ctx) throw new Error('useAuth must be used inside <AuthProvider>')
  return ctx
}
