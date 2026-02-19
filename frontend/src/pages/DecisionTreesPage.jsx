import { useEffect, useMemo, useState } from 'react';
import ReactFlow from 'react-flow-renderer';
import { apiGet } from '../api';

export default function DecisionTreesPage() {
  const [rules, setRules] = useState([]);

  useEffect(() => {
    apiGet('rules').then((resp) => setRules(resp.data || []));
  }, []);

  const nodes = useMemo(
    () =>
      rules.map((rule, idx) => ({
        id: String(rule.id),
        position: { x: 100 + idx * 220, y: 120 },
        data: { label: `${rule.rule_name}\nCondition: ${rule.condition_json}\nAction: ${rule.action_json}` },
      })),
    [rules],
  );

  const edges = useMemo(
    () =>
      rules.slice(1).map((rule, idx) => ({
        id: `e-${rules[idx].id}-${rule.id}`,
        source: String(rules[idx].id),
        target: String(rule.id),
      })),
    [rules],
  );

  return (
    <section>
      <h1>Decision Trees</h1>
      <div style={{ height: 400, border: '1px solid #ddd' }}>
        <ReactFlow nodes={nodes} edges={edges} fitView />
      </div>
      <aside>
        <h2>Rule Side Panel</h2>
        <pre>{JSON.stringify(rules, null, 2)}</pre>
      </aside>
    </section>
  );
}
