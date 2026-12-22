# Writing code for Secure Code Embeds

These instructions are for a coding agent, or anyone else, writing HTML, CSS,
and JavaScript that will be published with the Secure Code Embeds WordPress
plugin. The person you are helping will paste your output into two fields, Head
content and Body content, so it has to be divided the way the plugin expects.

## What to deliver

Finish with one labeled code block for each field you use, complete and ready to
paste:

1. **Head content**: CSS, web fonts, and JavaScript.
2. **Body content**: the HTML markup.

Either field can be empty; tell the user which. An embed with only head content
still has to be placed on a page to take effect.

If a field is too long to paste comfortably from your reply, save it as its own
file instead, containing only what goes in that field, and explain how to copy
its full contents.

When you revise the code, give the full contents of each field that changed, not
a partial snippet.

Both fields hold HTML. Wrap CSS in `<style>` and JavaScript in `<script>`. Don't
include `<!DOCTYPE>`, `<html>`, `<head>`, or `<body>` tags, because the code is
inserted into a page that already has them.

## How the code is output

Both fields are saved and output exactly as written. Nothing is sanitized,
escaped, minified, or compiled. PHP, WordPress shortcodes, and template syntax
don't run.

| | Head content | Body content |
| --- | --- | --- |
| Where | In the page's `<head>` | Inside a wrapper `<div>`, wherever the embed is placed |
| How often | Once per page, even if the embed is placed several times | Once for every placement |

The rest of the page, including its header, footer, styles, and scripts, comes
from the site's theme and plugins.

## Rules for reliable output

- **Use a module script.** Head content is parsed before the body exists. Put
  JavaScript in `<script type="module">`, which runs after the page is parsed and
  keeps its variables out of the global scope. Attach events in the script, since
  `onclick` attributes can't call a module's functions. If you need a classic
  script, wrap the code in a function and wait for `DOMContentLoaded`.
- **Support more than one placement.** The same body content may appear several
  times on a page. Use classes instead of `id` attributes, and have the script
  set up every matching element. If something needs a unique ID, such as a form
  label, generate it in the script unless the user specifies it will be used only once.
- **Scope the CSS.** Put the markup in one container with a distinctive class,
  and start every selector with it. Don't style `body`, `:root`, or bare
  elements such as `h1` and `button`. Theme styles also apply to your markup, so
  set the properties that matter to the design.
- **Scope the JavaScript.** Don't create global variables. Only select elements
  inside your container, and don't assume the page provides jQuery or any other
  library.
- **Fit the space available.** The theme decides how wide the embed is. Use a
  fluid layout, and don't assume it fills the window.
- **Make it accessible.** Everything must work with a keyboard and show visible
  focus. Use semantic HTML and labels, keep text contrast at WCAG AA or better,
  and honor `prefers-reduced-motion`.
- **Keep it self-contained.** The fields can't store separate files. Put CSS and
  JavaScript inline, and load images, fonts, and libraries from full `https://`
  URLs. Relative paths such as `./app.js` won't work. Pin libraries to an exact
  version. Ask for the URL of any image uploaded to the site's media library
  instead of inventing one.
- **Compile it first.** If you use JSX, TypeScript, Sass, or a framework, deliver
  the compiled browser code, bundled into inline `<script>` and `<style>` tags.
- **Don't rely on a server.** The plugin has no back end. Saving submissions or
  loading private data needs a separate service that accepts requests from the
  site's domain. Say so if the request depends on one.
- **Indent with tabs.** Use one tab per level in HTML, CSS, and JavaScript, with
  no spaces mixed in. The WordPress code editor indents with tabs, and shows a
  warning on HTML lines indented with spaces. This only affects editing, not how
  the code runs.
- **Never include secrets.** Everything in both fields is visible to anyone who
  views the page. Leave out passwords, private API keys, and access tokens, even
  if the user asks for them.
- **Users can override the other rules.** If a user asks for something contrary to
  one, warn them of the risk but allow it.

## Test before delivering

If you can run a browser, load the code in a test page that puts the head content
in `<head>` and the body content in a `<div>`. Don't include the test page in what
you deliver. Check that:

- Two copies of the body content on the same page work independently.
- The layout holds up in a narrow container, about 320 pixels wide, as well as a
  wide one.
- Every control works with the keyboard alone.
- The browser console shows no errors.

If you can't test it, tell the user what to check in the page preview.

## Example

Head content:

```html
<style>
	.acme-counter { padding: 1rem; border: 1px solid #ccc; }
	.acme-counter .acme-counter__button { font: inherit; padding: 0.5rem 1rem; }
</style>
<script type="module">
	document.querySelectorAll('.acme-counter').forEach((counter) => {
		const output = counter.querySelector('.acme-counter__value');
		let count = 0;

		counter.querySelector('.acme-counter__button').addEventListener('click', () => {
			count += 1;
			output.textContent = count;
		});
	});
</script>
```

Body content:

```html
<div class="acme-counter">
	<p>Clicks: <span class="acme-counter__value" aria-live="polite">0</span></p>
	<button class="acme-counter__button" type="button">Add one</button>
</div>
```

## Steps to give the user

1. In the WordPress admin, open **Code Embeds** and add or edit an entry.
2. Paste each code block, or the contents of each file, into the field with the
   same name.
3. Review the code, then publish the entry. Unpublished entries output nothing.
4. Edit a page, insert the **Code Embed** block, and select the entry.
5. Preview the page. The code doesn't run inside the editor.

If the code works on its own but not on the site, check the browser console. The
site may have a content security policy that blocks inline scripts or outside
domains.
