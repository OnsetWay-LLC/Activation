/*
|--------------------------------------------------------------------------
| Report Registry
|--------------------------------------------------------------------------
|
| التقارير الستة بتشترك في كل شي تقريباً: نفس المصادقة، نفس شكل
| الاستجابة (PDF)، ونفس حقلي التاريخ. اللي بيفرق بينها قائمة الفلاتر.
|
| فبدل ست شاشات متطابقة، الشاشة وحدة وكل تقرير بيوصف فلاتره هون.
| إضافة تقرير سابع = كائن جديد في هذه المصفوفة.
|
| الحقول مشتقّة حرفياً من Requests/Report/*.php — أي خيار مش موجود
| في قواعد التحقق رح يرجّع 422، وأي حقل ناقص بينحذف بصمت من
| validated() وبيطلع التقرير بلا فلترة وهو ساكت.
|
*/

export type FilterField =
  | { kind: 'date'; name: 'from_date' | 'to_date'; label: string }
  | { kind: 'text'; name: 'search'; label: string; placeholder: string }
  | { kind: 'plan'; name: 'plan_id'; label: string }
  | { kind: 'select'; name: string; label: string; options: Array<{ value: string; label: string }> }
  /* ثلاثي القيم: أي / نعم / لا — القاعدة nullable|boolean فالفراغ مسموح */
  | { kind: 'bool'; name: string; label: string }

export type ReportDef = {
  key: string
  path: string
  title: string
  description: string
  fields: FilterField[]
}

const FROM: FilterField = { kind: 'date', name: 'from_date', label: 'From' }
const TO: FilterField = { kind: 'date', name: 'to_date', label: 'To' }

const GROUP_BY: FilterField = {
  kind: 'select',
  name: 'group_by',
  label: 'Group by',
  options: [
    { value: 'day', label: 'Day' },
    { value: 'month', label: 'Month' },
    { value: 'year', label: 'Year' },
  ],
}

const PAYMENT_METHOD: FilterField = {
  kind: 'select',
  name: 'payment_method',
  label: 'Method',
  options: [
    { value: 'visa', label: 'Visa' },
    { value: 'cash', label: 'Cash' },
    { value: 'bank_transfer', label: 'Bank transfer' },
    { value: 'cliq', label: 'CliQ' },
  ],
}

const PLAN: FilterField = { kind: 'plan', name: 'plan_id', label: 'Plan' }

function search(placeholder: string): FilterField {
  return { kind: 'text', name: 'search', label: 'Search', placeholder }
}

export const REPORTS: ReportDef[] = [
  {
    key: 'clients',
    path: '/admin/reports/clients',
    title: 'Clients',
    description: 'Who signed up in a period, grouped and listed.',
    fields: [FROM, TO, GROUP_BY, search('Name, email or phone')],
  },

  {
    key: 'revenue',
    path: '/admin/reports/revenue',
    title: 'Revenue',
    description: 'Money collected, split by period, method and plan.',
    fields: [FROM, TO, GROUP_BY, PAYMENT_METHOD, PLAN, search('Client or plan')],
  },

  {
    key: 'payments',
    path: '/admin/reports/payments',
    title: 'Payments',
    description: 'Every payment with its status and method.',
    fields: [
      FROM,
      TO,
      GROUP_BY,
      {
        kind: 'select',
        name: 'payment_status',
        label: 'Status',
        options: [
          { value: 'paid', label: 'Paid' },
          { value: 'pending', label: 'Pending' },
          { value: 'rejected', label: 'Rejected' },
        ],
      },
      PAYMENT_METHOD,
      PLAN,
      search('Client or reference'),
    ],
  },

  {
    key: 'subscriptions',
    path: '/admin/reports/subscriptions',
    title: 'Subscriptions',
    description: 'Subscription mix by plan, term and state.',
    fields: [
      FROM,
      TO,
      GROUP_BY,
      PLAN,
      {
        kind: 'select',
        name: 'billing_period',
        label: 'Term',
        options: [
          { value: 'monthly', label: 'Monthly' },
          { value: 'quarterly', label: 'Quarterly' },
          { value: 'yearly', label: 'Yearly' },
        ],
      },
      {
        kind: 'select',
        name: 'status',
        label: 'Status',
        options: [
          { value: 'pending_activation', label: 'Pending activation' },
          { value: 'active', label: 'Active' },
          { value: 'expiring_soon', label: 'Expiring soon' },
          { value: 'expired', label: 'Expired' },
          { value: 'suspended', label: 'Suspended' },
          { value: 'cancelled', label: 'Cancelled' },
        ],
      },
      search('Client or plan'),
    ],
  },

  {
    key: 'activations',
    path: '/admin/reports/activations',
    title: 'Activations',
    description: 'How provisionings progressed after payment.',
    fields: [
      FROM,
      TO,
      GROUP_BY,
      {
        kind: 'select',
        name: 'status',
        label: 'Status',
        options: [
          { value: 'pending', label: 'Pending' },
          { value: 'processing', label: 'Processing' },
          { value: 'completed', label: 'Completed' },
          { value: 'failed', label: 'Failed' },
        ],
      },
      PLAN,
      search('Client or plan'),
    ],
  },

  {
    key: 'plans-performance',
    path: '/admin/reports/plans-performance',
    title: 'Plans performance',
    description: 'Which plans sell, and which sit unused.',
    /* ما في group_by هون — GeneratePlansPerformanceReportRequest ما بيقبله */
    fields: [
      FROM,
      TO,
      PLAN,
      { kind: 'bool', name: 'is_active', label: 'Active' },
      { kind: 'bool', name: 'quote_enabled', label: 'Quotes' },
      search('Plan name'),
    ],
  },
]

export function findReport(key: string | undefined): ReportDef {
  return REPORTS.find((report) => report.key === key) ?? REPORTS[0]
}
