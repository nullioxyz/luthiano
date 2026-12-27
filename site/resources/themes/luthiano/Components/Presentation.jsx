import Title from '@theme/Components/Title';
import { photoAttrs } from '@/helpers/images';

/** Foto e texto lado a lado: a oficina e o luthier. */
export default function Presentation({ item, as, tail, children }) {
  const photo = item.media?.[0];

  return (
    <section className="quem faixa">
      <div className="quem__grade">
        {photo && (
          <figure className="retrato">
            <img {...photoAttrs(photo, '(min-width:760px) 300px, 100vw')} alt="" loading="lazy" />
          </figure>
        )}
        <div className="quem__texto">
          <Title as={as} text={item.title} tail={tail} />
          {item.description && <p className="sub">{item.description}</p>}
          {item.description_secondary && <p className="sub">{item.description_secondary}</p>}
          {children}
        </div>
      </div>
    </section>
  );
}
