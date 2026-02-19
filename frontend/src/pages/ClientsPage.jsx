import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { apiGet } from '../api';

export default function ClientsPage() {
  const [clients, setClients] = useState([]);

  useEffect(() => {
    apiGet('clients').then((resp) => setClients(resp.data || []));
  }, []);

  return (
    <section>
      <h1>Clients</h1>
      <ul>
        {clients.map((client) => (
          <li key={client.id}>
            <Link to={`/clients/${client.id}`}>{client.name}</Link>
          </li>
        ))}
      </ul>
    </section>
  );
}
