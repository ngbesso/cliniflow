import { Navigate, Route, Routes } from 'react-router'
import { RequireAuth } from '../features/auth/components/RequireAuth'
import { AccountsPage } from '../features/accounts/pages/AccountsPage'
import { LoginPage } from '../features/auth/pages/LoginPage'
import { SetPasswordPage } from '../features/auth/pages/SetPasswordPage'
import { HomePage } from '../features/home/pages/HomePage'
import { LabResultsPage } from '../features/lab/pages/LabResultsPage'
import { PatientRecordPage } from '../features/patients/pages/PatientRecordPage'
import { RegisterPatientPage } from '../features/patients/pages/RegisterPatientPage'
import { MyPatientsPage } from '../features/queue/pages/MyPatientsPage'
import { QueuePage } from '../features/queue/pages/QueuePage'
import { SearchPatientsPage } from '../features/patients/pages/SearchPatientsPage'
import { TriageHistoryPage } from '../features/triage/pages/TriageHistoryPage'
import { TriagePage } from '../features/triage/pages/TriagePage'
import { AppShell } from './AppShell'

export function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route path="/definir-mot-de-passe" element={<SetPasswordPage />} />
      <Route
        element={
          <RequireAuth>
            <AppShell />
          </RequireAuth>
        }
      >
        <Route path="/" element={<HomePage />} />
        <Route path="/patients" element={<SearchPatientsPage />} />
        <Route path="/patients/nouveau" element={<RegisterPatientPage />} />
        <Route path="/patients/:patientId" element={<PatientRecordPage />} />
        <Route path="/patients/:patientId/triages" element={<TriageHistoryPage />} />
        <Route path="/triage" element={<TriagePage />} />
        <Route path="/file-attente" element={<QueuePage />} />
        <Route path="/mes-patients" element={<MyPatientsPage />} />
        <Route path="/resultats" element={<LabResultsPage />} />
        <Route path="/comptes" element={<AccountsPage />} />
      </Route>
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
