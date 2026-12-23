import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Panel from '@/Components/Analytics/Panel';

export default function Index({ auth, metrics, tracking }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-slate-800">Visitas</h2>}>
      <Head title="Visitas" />
      <Panel metrics={metrics} tracking={tracking} metricsRoute="analytics.metrics" />
    </AuthenticatedLayout>
  );
}
