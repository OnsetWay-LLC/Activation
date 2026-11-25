import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom'
import { AppShell } from '@/components/AppShell'
import { ThemeProvider } from '@/components/ThemeProvider'
import ActivationsPage from '@/features/activations/ActivationsPage'
import DashboardPage from '@/features/dashboard/DashboardPage'
import StartHerePage from '@/features/guide/StartHerePage'
import PlansPage from '@/features/plans/PlansPage'
import AuditLogPage from '@/features/audit/AuditLogPage'
import NotificationsPage from '@/features/notifications/NotificationsPage'
import PaymentsPage from '@/features/payments/PaymentsPage'
import SubscriptionsPage from '@/features/subscriptions/SubscriptionsPage'
import TenantsPage from '@/features/tenants/TenantsPage'
import ProductsPage from '@/features/products/ProductsPage'
import ReportsPage from '@/features/reports/ReportsPage'
import MailSettingsPage from '@/features/mail/MailSettingsPage'
import PaymentAccountsPage from '@/features/paymentAccounts/PaymentAccountsPage'
import QuotesPage from '@/features/quotes/QuotesPage'
import LimitRequestsPage from '@/features/limitRequests/LimitRequestsPage'
import RegistrationsPage from '@/features/registrations/RegistrationsPage'
import RolesPage from '@/features/roles/RolesPage'
import AdminsPage from '@/features/admins/AdminsPage'
import { AuthProvider, useAuth } from '@/features/auth/AuthContext'
import LoginPage from '@/features/auth/LoginPage'
import { SetupGate } from '@/features/auth/SetupGate'
import SetupPage from '@/features/auth/SetupPage'
import ForgotPasswordPage from '@/features/auth/ForgotPasswordPage'
import ResetPasswordPage from '@/features/auth/ResetPasswordPage'
import ChangePasswordPage from '@/features/auth/ChangePasswordPage'
import ProfilePage from '@/features/auth/ProfilePage'

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      refetchOnWindowFocus: false,
      staleTime: 30_000,
    },
  },
})

/*
| الهيكل انتقل لـ components/AppShell — عمود جانبي داخل لوحة، بدل
| الشريط العلوي. السبب مقاس: خمستعشر قسم ما بيدخلوا في سطر أفقي،
| وكانوا بيلتفّوا لسطرين على الشاشة العريضة.
*/

function RequireAuth() {
  const { user, loading } = useAuth()

  if (loading) {
    return (
      <div className="flex min-h-screen items-center justify-center">
        <span className="size-6 animate-spin rounded-full border-2 border-greige border-t-transparent" />
      </div>
    )
  }

  return user ? <AppShell /> : <Navigate to="/login" replace />
}

export default function App() {
  return (
    <ThemeProvider>
      <QueryClientProvider client={queryClient}>
        <BrowserRouter>
        <AuthProvider>
          <Routes>
            {/*
              SetupGate بتلفّ المسارين العامين. بتسأل الباك إند إذا في
              سوبر أدمن، وبتمنع الوصول للشاشة الغلط بالاتجاهين.
            */}
            <Route
              path="/setup"
              element={
                <SetupGate>
                  <SetupPage />
                </SetupGate>
              }
            />
            <Route
              path="/login"
              element={
                <SetupGate>
                  <LoginPage />
                </SetupGate>
              }
            />

            {/*
              برا SetupGate عن قصد: لو المستخدم وصله رابط إعادة تعيين،
              لازم يقدر يستخدمه بلا ما نستعلم عن حالة الإعداد أولاً.
            */}
            <Route path="/forgot-password" element={<ForgotPasswordPage />} />
            <Route path="/reset-password" element={<ResetPasswordPage />} />

            <Route element={<RequireAuth />}>
              <Route path="/dashboard" element={<DashboardPage />} />
              <Route path="/start" element={<StartHerePage />} />
              <Route path="/activations" element={<ActivationsPage />} />
              <Route path="/payments" element={<PaymentsPage />} />
              <Route path="/subscriptions" element={<SubscriptionsPage />} />
              <Route path="/tenants" element={<TenantsPage />} />
              <Route path="/products" element={<ProductsPage />} />
              <Route path="/notifications" element={<NotificationsPage />} />
              <Route path="/plans" element={<PlansPage />} />
              <Route path="/registrations" element={<RegistrationsPage />} />
              <Route path="/quotes" element={<QuotesPage />} />
              <Route path="/limit-requests" element={<LimitRequestsPage />} />
              <Route path="/reports/:report" element={<ReportsPage />} />
              <Route path="/reports" element={<Navigate to="/reports/clients" replace />} />
              <Route path="/audit-logs" element={<AuditLogPage />} />
              <Route path="/settings/mail" element={<MailSettingsPage />} />
              <Route path="/settings/payment-accounts" element={<PaymentAccountsPage />} />
              <Route path="/roles" element={<RolesPage />} />
              <Route path="/admins" element={<AdminsPage />} />
              <Route path="/profile" element={<ProfilePage />} />
              <Route path="/change-password" element={<ChangePasswordPage />} />
              <Route path="*" element={<Navigate to="/dashboard" replace />} />
            </Route>
          </Routes>
        </AuthProvider>
        </BrowserRouter>
      </QueryClientProvider>
    </ThemeProvider>
  )
}
