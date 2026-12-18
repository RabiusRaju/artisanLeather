import { tokenizeLegalText } from '../lib/legalPage'

export default function LegalText({ text }) {
  return (
    <p>
      {tokenizeLegalText(text).map((token, index) => token.type === 'link' ? (
        <a
          key={`${token.href}-${index}`}
          href={token.href}
          className="text-gold/70 underline decoration-gold/30 underline-offset-4 transition-colors hover:text-gold"
          target="_blank"
          rel="noopener noreferrer"
        >
          {token.value}
        </a>
      ) : (
        <span key={index}>{token.value}</span>
      ))}
    </p>
  )
}
