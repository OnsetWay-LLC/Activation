import { useEffect, useState } from 'react'

/*
| بيرجّع القيمة بعد ما تهدأ لمدة delay.
|
| البحث في الخادم: بلا هاد كل ضغطة زر بتطلق طلب. مع 300ms بينطلق
| طلب واحد لما المستخدم يوقف يكتب. القيمة المعروضة في الحقل بتضل
| فورية — اللي بيتأخر هو الطلب بس، فما في إحساس بالبطء.
*/
export function useDebounced<T>(value: T, delay = 300): T {
  const [settled, setSettled] = useState(value)

  useEffect(() => {
    const timer = setTimeout(() => setSettled(value), delay)
    return () => clearTimeout(timer)
  }, [value, delay])

  return settled
}
