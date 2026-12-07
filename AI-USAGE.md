# AI usage disclosure

**Tool:** Claude (Anthropic), Opus model, used through claude.ai with its file and code tools.

## What the AI was used for

- Reading the test brief (PDF) and the Figma exports, and listing gaps and ambiguities.
- Drafting `TASK-UNDERSTANDING.md` and `README.md`.
- Writing the theme code: PHP templates and `inc/` modules, the React meta box, CSS, the Interactivity API store, the tracking script, the lead form script, the seeder and the unit tests.
- Testing on a local WordPress 6.8 install. This included:
  - requesting every route
  - checking the tracking endpoint with valid and invalid payloads
  - a Playwright browser run of the filter, tracking, popup and admin meta box
  - capturing the sample log lines in the README

I reviewed the output, tested it and am responsible for the submission.

## Prompts used

1. *"please read this"*, with the PDF `WordPress_Practical.docx.pdf` attached.
2. *"[Figma link] University Website (Copy)"*, to share the design.
3. Six Figma exports attached: Home, the Undergraduate and Postgraduate screens, the lead form popup, the Thank-you alert and the slider hover state.
4. *"yes it will work on wordpress so create according install wordpress and everything will work"*, in reply to the offer to write TASK-UNDERSTANDING.md and build the theme.
5. *"not react admin panel it's wordpress website"* and *"what are you creating ??"*: clarifications during the build. The React part is only the Program edit meta box required by Task 3.

<!-- Add any further prompts you use (e.g. for the video script or PR descriptions) here. -->
