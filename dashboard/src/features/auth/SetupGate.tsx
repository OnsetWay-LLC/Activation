import { useQuery } from '@tanstack/react-query'
import { Navigate, useLocation } from 'react-router-dom'
import { ErrorState } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { getSetupStatus } from './setupApi'

/*
|--------------------------------------------------------------------------
| Setup Gate
|--------------------------------------------------------------------------
|
| أول شي بيصير لما يفتح التطبيق — قبل تسجيل الدخول.
|
|   setup_required = true   →  ما في سوبر أدمن، وجّه لإنشاء الحساب الأول
|   setup_required = false  →  في سوبر أدمن، وجّه لتسجيل الدخول
|
| البوابة بتلفّ المسارين الاثنين عشان يستحيل توصل لشاشة غلط:
| لو حدا فتح /setup وفي سوبر أدمن أصلاً، بينرمي على /login والعكس صحيح.
|
| staleTime: Infinity لأن الجواب بيتغيّر مرة وحدة بعمر النظام. بعد إنشاء
| الحساب منبطّل الـ query يدوياً بدل ما نستعلم كل مرة.
|
*/

export function SetupGate({ children }: { children: React.ReactNode }) {
  const location = useLocation()

  const query = useQuery({
    queryKey: ['setup-status'],
    queryFn: getSetupStatus,
    staleTime: Infinity,
    retry: 1,
  })

  if (query.isPending) {
    return (
      <div className="flex min-h-screen items-center justify-center">
        <span className="size-6 animate-spin rounded-full border-2 border-greige border-t-transparent" />
      </div>
    )
  }

  /*
  | فشل هون معناه الباك إند مش شغّال أو غير موصول. منوقف كل شي بدل ما
  | نخمّن — لأن التخمين الغلط بيعرض شاشة إنشاء سوبر أدمن لنظام إله
  | سوبر أدمن أصلاً، وهي أسوأ رسالة ممكن نعرضها.
  */
  if (query.isError) {
    return (
      <div className="flex min-h-screen items-center justify-center px-5">
        <div className="w-full max-w-md">
          <ErrorState
            message={`${errorMessage(query.error)} — make sure the API is running.`}
            onRetry={() => void query.refetch()}
          />
        </div>
      </div>
    )
  }

  const setupRequired = query.data.setup_required
  const onSetupRoute = location.pathname === '/setup'

  if (setupRequired && !onSetupRoute) {
    return <Navigate to="/setup" replace />
  }

  if (!setupRequired && onSetupRoute) {
    return <Navigate to="/login" replace />
  }

  return <>{children}</>
}
