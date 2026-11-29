import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { createAccount, deactivateAccount, fetchAccounts } from '../api/accountsApi'

export const accountsQueryKey = ['accounts'] as const

export function useAccounts() {
  return useQuery({ queryKey: accountsQueryKey, queryFn: fetchAccounts })
}

export function useCreateAccount() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: createAccount,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: accountsQueryKey }),
  })
}

export function useDeactivateAccount() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: deactivateAccount,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: accountsQueryKey }),
  })
}
