import { whatsappUrl } from '@/helpers/catalog';
import { trackLeadConversion } from '@/helpers/tracking';

/** Todo link para o WhatsApp passa por aqui, para o clique ser contado como contato. */
export default function WhatsappLink({ number, message, tracking = {}, children, ...props }) {
  if (!number) return null;

  return (
    <a
      href={whatsappUrl(number, message)}
      target="_blank"
      rel="noopener noreferrer"
      onClick={() => trackLeadConversion(tracking)}
      {...props}
    >
      {children}
    </a>
  );
}
