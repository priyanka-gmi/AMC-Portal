import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { apiGet } from '../api';

export default function ClientDetailPage() {
  const { id } = useParams();
  const [client, setClient] = useState(null);
  const [contacts, setContacts] = useState([]);

  useEffect(() => {
    apiGet('clients', { id }).then((resp) => setClient(resp.data));
    apiGet('clients-contacts', { id }).then((resp) => setContacts(resp.data || []));
  }, [id]);

  if (!client) return <p>Loading client...</p>;

  return (
    <section>
      <h1>{client.name}</h1>
      <pre>{JSON.stringify(client, null, 2)}</pre>
      <h2>Contacts</h2>
      <pre>{JSON.stringify(contacts, null, 2)}</pre>
    </section>
  );
}
