/* Admin Account: username, password, other devices, diary of changes. */
import { act, api, ApiError, ask, button, date, fail, field, fill, h, icon, iconButton, state, toast } from '../lib.js';
import { activity } from './dashboard.js';

function secret(name, autocomplete) {
  const input = h('input.input', { type: 'password', name, autocomplete, required: true });
  const eye = h('button.secret__eye', { 'aria-label': 'Show password', onclick: () => { const on = input.type === 'password'; input.type = on ? 'text' : 'password'; eye.replaceChildren(icon(on ? 'eye-off' : 'eye')); eye.setAttribute('aria-label', on ? 'Hide password' : 'Show password'); } }, icon('eye'));
  return Object.assign(h('span.secret', { style: { display: 'block' } }, input, eye), { input });
}

function form(rows, label, submit) {
  const btn = h('button.btn.btn--primary', { type: 'submit' }, label);
  const el = h('form.stack', { onsubmit: async (e) => {
    e.preventDefault();
    for (const x of el.querySelectorAll('.field__error')) x.remove();
    btn.disabled = true;
    try { await submit(); } catch (err) {
      if (err instanceof ApiError) for (const [k, why] of Object.entries(err.fields)) el.querySelector(`[name="${k}"]`)?.closest('.field').append(h('small.field__error', why));
      fail(err);
    } finally { btn.disabled = false; }
  } }, rows, h('div', btn));
  return el;
}

export default function account(root) {
  const facts = h('dl.facts');
  const draw = () => {
    const a = state.account;
    const row = (k, v) => v && h('div', h('dt', k), h('dd', v));
    fill(facts, row('Username', a.username), row('Account created', a.created && date(a.created)), row('Password changed', a.changed && date(a.changed)), row('This sign-in', a.last_login && date(a.last_login)), row('Sign-in before', a.previous_login && date(a.previous_login)));
  };
  draw();

  const [now, fresh, again] = [secret('current', 'current-password'), secret('new', 'new-password'), secret('repeat', 'new-password')];
  const pass = form([field('Current password', now), field('New password', fresh, { help: `At least ${state.min} characters. A sentence that only you know is best.` }), field('Repeat the new password', again)], 'Change password', async () => {
    if (fresh.input.value !== again.input.value) throw new ApiError('The two new passwords are not the same.', 422, { repeat: 'Not the same' });
    const a = await api('account.password', { current: now.input.value, new: fresh.input.value });
    state.account = a.account; draw(); pass.reset();
    toast('Password changed. All other devices are signed out.');
  });
  const name = h('input.input', { name: 'username', value: state.account.username, minlength: 3, maxlength: 60, required: true, autocapitalize: 'none', autocomplete: 'username' });
  const key = secret('current', 'current-password');
  const user = form([field('Username', name), field('Current password', key)], 'Change username', async () => {
    const a = await api('account.username', { current: key.input.value, username: name.value });
    state.account = a.account; draw(); key.input.value = '';
    toast('Username changed.');
  });
  const others = button('Sign out everywhere else', 'logout', async () => {
    if (await ask({ title: 'Sign out all other devices?', text: 'You stay signed in here.', ok: 'Sign them out' })) act(others, () => api('account.others'), 'All other devices are signed out.');
  });
  const card = (title, ...kids) => h('section.card', h('div.card__head', h('h2', title)), h('div.card__body', kids));
  fill(root, h('div.cols', h('div.stack', card('Change password', pass), card('Change username', user)),
    h('div.stack', card('Account', facts, h('div', { style: { marginTop: '18px' } }, others), h('p.field__help', 'You are signed out automatically after one hour without activity.')), card('Recent activity', activity(state.activity)))));
}
