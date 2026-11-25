import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { fetchStatus, type OnboardingStatus, type Stage } from './api'

/*
|--------------------------------------------------------------------------
| Stage Guard
|--------------------------------------------------------------------------
|
| شاشات الرحلة كانت مفتوحة لأي حد معه توكن — الرابط وحده بيكفي.
|
| فعميل خلّص الدفع وتفعّل صالونه، لو رجع على /payment/40 (زر الرجوع
| في المتصفح · تبويب قديم · رابط محفوظ) كان بيشوف نموذج الدفع زي ما
| هو، ويقدر يسجّل دفعة ثانية لطلب مدفوع.
|
| الحارس بيسأل GET /client/status — نفس المصدر اللي بترسم منه شاشة
| الرحلة — وبيحوّل لو المرحلة ما بتسمح بالشاشة.
|
| RequireAuth في App.tsx بيفحص وجود التوكن بس. هاد بيفحص **المرحلة**،
| وهي إشي ما بتعرفه الواجهة إلا من السيرفر.
|
*/

type Guard =
  | { state: 'checking' }
  | { state: 'allowed'; status: OnboardingStatus }

export function useStageGuard(allowed: readonly Stage[], fallback = '/'): Guard {
  const navigate = useNavigate()
  const [guard, setGuard] = useState<Guard>({ state: 'checking' })

  useEffect(() => {
    let alive = true

    fetchStatus()
      .then((status) => {
        if (!alive) return

        if (!allowed.includes(status.stage)) {
          navigate(fallback, { replace: true })
          return
        }

        setGuard({ state: 'allowed', status })
      })
      .catch(() => {
        /*
          فشل الفحص ما بيحجب الشاشة: انقطاع شبكة لحظي ما لازم يمنع
          عميل من دفع مستحق عليه. السيرفر بيضل الحكم — أي فعل غير
          مسموح بيرجع 409 من خدمته.
        */
        if (alive) setGuard({ state: 'allowed', status: null as never })
      })

    return () => {
      alive = false
    }
    /* allowed مصفوفة حرفية في كل نداء — التسلسل بيمنع حلقة لا نهائية */
  }, [allowed.join(','), fallback, navigate])

  return guard
}
