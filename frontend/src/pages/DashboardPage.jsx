import { useEffect, useState } from 'react';
import { apiGet } from '../api';

export default function DashboardPage() {
  const [data, setData] = useState(null);

  useEffect(() => {
    apiGet('dashboard').then((resp) => setData(resp.data || {}));
  }, []);

  if (!data) return <p>Loading dashboard...</p>;

  return (
    <section>
      <h1>Dashboard</h1>
      <pre>{JSON.stringify(data, null, 2)}</pre>
    </section>
  );
}
