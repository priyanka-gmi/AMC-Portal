function modal(id, show) {
  const el = document.getElementById(id);
  if (!el) return;
  el.style.display = show ? 'block' : 'none';
  el.classList.toggle('show', show);
}

function openClientEdit(id, owner, am, esc, ro, notes) {
  document.getElementById('c_id').value = id;
  document.getElementById('c_owner').value = owner;
  document.getElementById('c_am').value = am;
  document.getElementById('c_es').value = esc;
  document.getElementById('c_ro').value = ro;
  document.getElementById('c_in').value = notes;
  modal('clientModal', true);
}
function closeModal() { modal('clientModal', false); }
async function saveClient() {
  const payload = {
    id: document.getElementById('c_id').value,
    cs_owner: document.getElementById('c_owner').value,
    account_manager: document.getElementById('c_am').value,
    escalation_contact: document.getElementById('c_es').value,
    risk_override: document.getElementById('c_ro').value,
    internal_notes: document.getElementById('c_in').value
  };
  await fetch('/api/client/update', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
  location.reload();
}

function openDecisionModal(clientId) { document.getElementById('d_client_id').value = clientId; modal('decisionModal', true); }
function closeDecisionModal() { modal('decisionModal', false); }
async function saveDecision() {
  const payload = {
    client_id: document.getElementById('d_client_id').value,
    context: document.getElementById('d_context').value,
    system_recommendation: document.getElementById('d_reco').value,
    final_decision: document.getElementById('d_final').value,
    override_reason: document.getElementById('d_reason').value,
    decided_by: document.getElementById('d_by').value
  };
  await fetch('/api/decision/create', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(payload) });
  location.reload();
}

function priorityReason(clientId) {
  const reason = prompt('Reason for priority change');
  if (!reason) return;
  fetch('/api/decision/create', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({client_id: clientId, context: 'Priority Change', system_recommendation: 'Priority changed inline', final_decision: 'Priority updated', override_reason: reason, decided_by: 'Ops User'})
  }).then(() => alert('Priority decision logged'));
}

async function toggleApproval(taskId, checked) {
  await fetch('/api/task/toggle-approval', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({task_id: taskId, requires_approval: checked ? 1 : 0})});
}

async function setApproval(id, approved) {
  await fetch('/api/approval/update', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({id, approved, approved_by: 'Ops User'})});
  location.reload();
}
