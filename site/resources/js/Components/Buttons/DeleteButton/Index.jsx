import React from 'react';
import { TrashIcon } from '@heroicons/react/24/solid';
import { router } from '@inertiajs/react';
import Swal from 'sweetalert2';

export default function DeleteButton ({ deleteUrl, compact = false, label = 'Excluir', text = 'Ele sai do site e do painel.' }) {
  const handleDelete = () => {
    Swal.fire({
      title: "Excluir este registro?",
      text,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#b91c1c",
      cancelButtonColor: "#475569",
      confirmButtonText: "Excluir",
      cancelButtonText: "Cancelar"
    }).then((result) => {
      if (result.isConfirmed) {
        router.delete(deleteUrl, { preserveScroll: true, preserveState: false });
      }
    });
  };

  return (
    <button
      type="button"
      onClick={handleDelete}
      className={
        compact
          ? 'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-700'
          : 'inline-flex min-h-11 items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700 transition hover:bg-red-100'
      }
      aria-label={label}
      title={label}
    >
      <TrashIcon className="h-5 w-5" />
      {!compact && <span>{label}</span>}
    </button>
  )
};
