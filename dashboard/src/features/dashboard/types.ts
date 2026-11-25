/*
| مشتقة من App\ProjectAdmin\Services\Dashboard\DashboardService
| عبر DashboardOverviewResource.
|
| كل المبالغ بتوصل كنصوص ("0.00") لأن Laravel بيسلسل decimal هيك —
| منحوّلها بـ Number() عند العرض لا بالنوع، عشان ما نخسر الدقة بالطريق.
*/

export type Metric = {
  total: number
  growth_percent: number
}

export type RevenueMetric = {
  total_revenue: string
  growth_percent: number
}

export type ActivityType =
  | 'registration_created'
  | 'payment_received'
  | 'activation_completed'
  | 'subscription_renewed'

export type Activity = {
  type: ActivityType
  reference_id: number
  title: string
  description: string | null
  occurred_at: string
}

export type DashboardOverview = {
  summary: {
    tenants: Metric
    registration_users: Metric
    payments: RevenueMetric
    active_subscriptions: Metric
  }

  subscription_status: {
    total: number
    active: number
    expiring_soon: number
    expired: number
  }

  /*
  | ملاحظة: 'suspended' موجودة هون بس ما في كود بيكتبها على
  | tenants.status — بتضل صفر دايماً. مقصود إبقاؤها حسب قرارك.
  */
  tenants_overview: {
    total: number
    active: number
    provisioning: number
    suspended: number
    failed: number
  }

  revenue_overview: {
    period: string
    data: Array<{
      month: string
      month_key: string
      revenue: string
    }>
  }

  recent_activities: Activity[]
}
