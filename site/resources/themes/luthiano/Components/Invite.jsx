import Icon from '@theme/Components/Icon';
import Title from '@theme/Components/Title';
import WhatsappLink from '@/Components/Site/WhatsappLink';
import { invite, messages } from '@theme/theme';

/** Convite para visitar a oficina, sobre foto. */
export default function Invite({ site }) {
  return (
    <section className="hero">
      <div className="hero__foto"><img src={invite.photo} alt="" loading="lazy" /></div>
      <div className="hero__veu" />
      <div className="hero__in">
        <div className="faixa">
          <Title text={invite.title} tail={3} />
          <p>{invite.text}</p>
          <WhatsappLink className="btn btn--amb btn--grande" number={site.whatsapp} message={messages.visit}>
            <Icon name="chat" />{invite.button}
          </WhatsappLink>
        </div>
      </div>
    </section>
  );
}
