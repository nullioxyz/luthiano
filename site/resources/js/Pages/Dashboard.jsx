import { Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Panel from '@/Components/Analytics/Panel';

export default function Index({ auth, metrics, tracking }) {
  return (
    <AuthenticatedLayout user={auth.user} header={<h2 className="text-xl font-semibold text-slate-800">Início</h2>}>
      <Head title="Início" />
      <Panel metrics={metrics} tracking={tracking} metricsRoute="dashboard.metrics" />
    </AuthenticatedLayout>
  );
}
