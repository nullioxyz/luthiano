import { brand } from '@theme/theme';

export default function ApplicationLogo({ className = '' }) {
  return <img {...brand.adminLogo} alt={brand.name} className={className} />;
}
