import { Button, ExternalLink } from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';

interface AuthoringGuideSettings {
  content: string;
  url: string;
}

declare global {
  interface Window {
    wpSecureCodeEmbedsGuide?: AuthoringGuideSettings | null;
  }
}

/**
 * Offers the instructions for coding agents, as a link and as text to copy.
 * Renders nothing if the server didn't pass the guide.
 */
export default function AuthoringGuide() {
  const guide = window.wpSecureCodeEmbedsGuide;
  const { createSuccessNotice } = useDispatch('core/notices');
  const copyRef = useCopyToClipboard<HTMLButtonElement>(guide?.content ?? '', () => {
    createSuccessNotice(__('Instructions copied.', 'wp-secure-code-embeds'), { type: 'snackbar' });
  });

  if (!guide) {
    return null;
  }

  return (
    <div className="wp-secure-code-embeds-authoring-guide">
      <p>
        {__(
          'Using an AI coding agent? Give it these instructions so its code fits the fields below.',
          'wp-secure-code-embeds',
        )}
      </p>
      <Button ref={copyRef} size="compact" variant="secondary">
        {__('Copy instructions', 'wp-secure-code-embeds')}
      </Button>
      <ExternalLink href={guide.url}>
        {__('Instructions file', 'wp-secure-code-embeds')}
      </ExternalLink>
    </div>
  );
}
