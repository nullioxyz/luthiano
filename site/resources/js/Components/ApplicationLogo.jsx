import logo from '../../images/logo-luthiano-escuro.png';

export default function ApplicationLogo({ className = '' }) {
  return <img src={logo} alt="Luthiano" width="528" height="261" className={className} />;
}
