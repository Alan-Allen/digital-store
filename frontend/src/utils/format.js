const priceFormatter = new Intl.NumberFormat('zh-TW', {
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
})

/** 將金額格式化為 NT$ 1,200 的形式 */
export const formatPrice = (value) => `NT$ ${priceFormatter.format(Number(value) || 0)}`

/** 從 axios 錯誤物件取出最適合顯示給使用者的訊息 */
export const getErrorMessage = (err, fallback = '發生錯誤，請稍後再試') => {
  const data = err?.response?.data
  const firstFieldError = data?.errors ? Object.values(data.errors).flat()[0] : null
  return firstFieldError || data?.message || fallback
}
