import { useEffect, useState } from 'react';
import { apiGet } from '../api';

export default function RulesPage() {
  const [rules, setRules] = useState([]);

  useEffect(() => {
    apiGet('rules').then((resp) => setRules(resp.data || []));
  }, []);

  return (
    <section>
      <h1>Global Rules</h1>
      <pre>{JSON.stringify(rules, null, 2)}</pre>
    </section>
  );
}
