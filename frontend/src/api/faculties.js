import { apiFetch } from './client'

export function getFaculties() {
  return apiFetch('/faculties')
}
