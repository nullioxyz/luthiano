import { Head, router } from '@inertiajs/react';
import Icon from '@theme/Components/Icon';
import ListEnd from '@theme/Components/ListEnd';
import TrustStrip from '@theme/Components/TrustStrip';
import Vitrine, { ProductGrid } from '@theme/Components/Vitrine';
import { catalogUrl } from '@/helpers/catalog';
import useInfiniteList from '@/hooks/useInfiniteList';
import Layout from '@theme/Layout';
import { catalog } from '@theme/theme';

function GrowingGrid({ site, ids, products, name, filtered }) {
  const list = useInfiniteList(ids, products, 'site.catalog.batch', name);

  return (
    <>
      <ProductGrid products={list.items} site={site} filtered={filtered} />
      <ListEnd list={list} label={catalog.retry} />
    </>
  );
}

function OrderSelect({ value, category }) {
  // `replace`: trocar a ordem não cria um passo no "voltar" nem conta como nova visita.
  const change = (event) => router.get(catalogUrl(category, event.target.value), {}, {
    only: ['ids', 'products', 'order'], preserveState: true, preserveScroll: true, replace: true,
  });

  return (
    <div className="ordenar">
      <label htmlFor="ordenar">Ordenar</label>
      <div className="ordenar__campo">
        <select id="ordenar" value={value} onChange={change}>
          <option value="">Relevância</option>
          <option value="menor">Menor preço</option>
          <option value="maior">Maior preço</option>
        </select>
        <Icon name="down" size={11} />
      </div>
    </div>
  );
}

export default function Catalog({ site, navigation, category, order, ids, products, totals, meta_title: title }) {
  // Lista nova a cada categoria ou ordem.
  const name = `acervo-${category?.slug ?? ''}-${order}`;

  return (
    <Layout site={site} navigation={navigation} active={category?.slug ?? ''}>
      <Head title={category ? `${category.title} · ${title}` : title} />
      <div className="pagina">
        <Vitrine
          heading="h1"
          title={category ? `No ${catalog.name} · ${category.title}` : catalog.now}
          tail={category?.title.split(' ').length}
          totals={totals}
          controls={<OrderSelect value={order} category={category?.slug} />}
        >
          <GrowingGrid key={name} name={name} site={site} ids={ids} products={products} filtered={Boolean(category)} />
        </Vitrine>
      </div>
      <TrustStrip site={site} />
    </Layout>
  );
}
