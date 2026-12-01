export const YEARS = [1, 2, 3, 4, 5]

// 5 means "ปี 5 ขึ้นไป" (RMUTT programmes run 4–5 years).
export function yearLabel(year) {
  return Number(year) >= 5 ? 'ปี 5 ขึ้นไป' : `ปี ${year}`
}
