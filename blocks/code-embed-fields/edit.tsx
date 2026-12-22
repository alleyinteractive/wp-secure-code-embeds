import { useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { useEntityProp } from '@wordpress/core-data';
import { useId } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import AuthoringGuide from './authoring-guide';
import CodeEditorControl, { CodeEditorInstructions } from './code-editor-control';

import './index.scss';

const HEAD_META_KEY = 'secure_code_embed_head';
const BODY_META_KEY = 'secure_code_embed_body';

interface EditProps {
  context: {
    postId?: number;
    postType?: string;
  };
}

type CodeEmbedMeta = Record<string, unknown>;

/**
 * The wp-secure-code-embeds/code-embed-fields block edit function.
 *
 * Edits the entry's head and body code, which are saved to post meta. The
 * block itself saves nothing to post content.
 *
 * @return {WPElement} Element to render.
 */
export default function Edit({ context: { postId, postType = 'secure_code_embed' } }: EditProps) {
  const [rawMeta, setMeta] = useEntityProp('postType', postType, 'meta', postId);
  const meta = rawMeta as CodeEmbedMeta | undefined;
  const instructionsId = `wp-secure-code-embeds-code-editor-instructions-${useId()}`;

  const getValue = (key: string): string => {
    const value = meta?.[key];
    return typeof value === 'string' ? value : '';
  };

  const setValue = (key: string, value: string) => setMeta({ ...meta, [key]: value });

  return (
    <div {...useBlockProps()}>
      <Notice status="warning" isDismissible={false}>
        {__(
          'Code saved here is output on the site exactly as written. It is not sanitized or escaped. Only save code you reviewed and trust.',
          'wp-secure-code-embeds',
        )}
      </Notice>
      <AuthoringGuide />
      <CodeEditorInstructions id={instructionsId} />
      <CodeEditorControl
        help={__(
          'Output in the document <head> of every page that includes this code embed, once per page. Use it for CSS, web fonts, and scripts that must load before the page body.',
          'wp-secure-code-embeds',
        )}
        instructionsId={instructionsId}
        label={__('Head content', 'wp-secure-code-embeds')}
        minLines={12}
        onChange={(value: string) => setValue(HEAD_META_KEY, value)}
        value={getValue(HEAD_META_KEY)}
      />
      <CodeEditorControl
        help={__(
          'Output wherever the Code Embed block is placed on a page.',
          'wp-secure-code-embeds',
        )}
        instructionsId={instructionsId}
        label={__('Body content', 'wp-secure-code-embeds')}
        minLines={24}
        onChange={(value: string) => setValue(BODY_META_KEY, value)}
        value={getValue(BODY_META_KEY)}
      />
    </div>
  );
}
