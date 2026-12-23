import { useState } from 'react';
import { router } from '@inertiajs/react';
import Swal from 'sweetalert2';

const button = 'inline-flex min-h-11 items-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50';

/** Senha provisória: criada pelo sistema, mostrada uma vez e trocada pela pessoa no próximo acesso. */
export default function PasswordCard({ account, temporaryPassword }) {
  const [copied, setCopied] = useState(false);

  const copy = () => navigator.clipboard?.writeText(temporaryPassword).then(() => setCopied(true), () => {});

  const reset = () => Swal.fire({
    title: 'Criar senha provisória?',
    text: 'A senha atual para de funcionar e a pessoa sai do painel em todos os aparelhos.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#0f172a',
    cancelButtonColor: '#475569',
    confirmButtonText: 'Criar',
    cancelButtonText: 'Cancelar',
  }).then(({ isConfirmed }) => isConfirmed && router.post(route('user.reset-password', account.id), {}, { onSuccess: () => setCopied(false) }));

  return (
    <section className="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <h3 className="text-base font-semibold text-slate-800">Senha</h3>
      {temporaryPassword ? (
        <>
          <p className="mt-1 text-sm text-slate-600">
            Envie esta senha para {account.name}. Ela só aparece agora; no próximo acesso, a pessoa escolhe a própria.
          </p>
          <div className="mt-3 flex flex-wrap items-center gap-3">
            <code className="select-all rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-lg tracking-wide text-slate-900">{temporaryPassword}</code>
            <button type="button" className={button} onClick={copy}>{copied ? 'Copiada' : 'Copiar'}</button>
          </div>
        </>
      ) : (
        <>
          <p className="mt-1 text-sm text-slate-600">
            {account.must_change_password
              ? 'Esta conta ainda está com a senha provisória. Se ela se perdeu, crie outra.'
              : 'Se a pessoa esqueceu a senha, crie uma provisória. No próximo acesso, ela escolhe a nova.'}
          </p>
          <button type="button" className={`${button} mt-3`} onClick={reset}>Criar senha provisória</button>
        </>
      )}
    </section>
  );
}
