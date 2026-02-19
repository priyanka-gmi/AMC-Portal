import { Link, Navigate, Route, Routes } from 'react-router-dom';
import DashboardPage from './pages/DashboardPage';
import ClientsPage from './pages/ClientsPage';
import ClientDetailPage from './pages/ClientDetailPage';
import RulesPage from './pages/RulesPage';
import DecisionTreesPage from './pages/DecisionTreesPage';

export default function App() {
  return (
    <div className="app-shell">
      <nav>
        <Link to="/dashboard">Dashboard</Link>
        <Link to="/clients">Clients</Link>
        <Link to="/rules">Rules</Link>
        <Link to="/decision-trees">Decision Trees</Link>
      </nav>
      <main>
        <Routes>
          <Route path="/" element={<Navigate to="/dashboard" replace />} />
          <Route path="/dashboard" element={<DashboardPage />} />
          <Route path="/clients" element={<ClientsPage />} />
          <Route path="/clients/:id" element={<ClientDetailPage />} />
          <Route path="/rules" element={<RulesPage />} />
          <Route path="/decision-trees" element={<DecisionTreesPage />} />
        </Routes>
      </main>
    </div>
  );
}
