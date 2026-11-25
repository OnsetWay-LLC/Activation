import { Navigate, Route, Routes } from 'react-router-dom'
import { getToken } from '@/lib/api'
import LoginPage from '@/features/auth/LoginPage'
import RegisterPage from '@/features/auth/RegisterPage'
import ForgotPasswordPage from '@/features/auth/ForgotPasswordPage'
import ResetPasswordPage from '@/features/auth/ResetPasswordPage'
import PlansPage from '@/features/plans/PlansPage'
import PaymentPage from '@/features/payment/PaymentPage'
import JourneyPage from '@/features/journey/JourneyPage'

/*
| مسارات واجهة العميل.
|
| الخطط هي شاشة ما بعد الدخول — أول خطوة في المسار:
|   الخطة → طلب أو عرض سعر → دفع → تفعيل → المنتج
|
| /payment/:orderId بياخد معرّف الطلب من الرابط — الطلب بينعرف
| مرة وحدة في رد POST /orders وما في GET لإعادة جلبه.
|
| الحارس بيفحص وجود التوكن فقط، مش صلاحيته. الفحص الحقيقي بيصير عند
| أول نداء محمي: الاعتراض في lib/api.ts بيجرّب تجديد مرة، ولو فشل
| بيبعث auth:expired. الواجهة ما بتقدر تتأكد من توكن بلا ما تسأل
| السيرفر، والادّعاء بالعكس بيعطي أمان وهمي.
*/
function RequireAuth({ children }: { children: React.ReactNode }) {
  return getToken() ? <>{children}</> : <Navigate to="/login" replace />
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route path="/register" element={<RegisterPage />} />

      {/*
        إعادة تعيين كلمة المرور عامة بالضرورة: المستخدم وصل هون
        لأنه **مش** قادر يسجّل دخول. التوكن في الرابط هو الإثبات.
      */}
      <Route path="/forgot-password" element={<ForgotPasswordPage />} />
      <Route path="/reset-password" element={<ResetPasswordPage />} />

      <Route
        path="/plans"
        element={
          <RequireAuth>
            <PlansPage />
          </RequireAuth>
        }
      />

      <Route
        path="/payment/:orderId"
        element={
          <RequireAuth>
            <PaymentPage />
          </RequireAuth>
        }
      />

      {/*
        الجذر = شاشة الرحلة. قبلها كان بيحوّل على /plans، فعميل دافع
        ومستنّي التفعيل كان يرجع يشوف الخطط بلا أي إشارة لطلبه.
      */}
      <Route
        path="/"
        element={
          <RequireAuth>
            <JourneyPage />
          </RequireAuth>
        }
      />

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
