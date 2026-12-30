# File templates and coverage checklist

> Moved verbatim from the former monolithic `SKILL.md`. Entry point: `../SKILL.md`.

## File Templates

### Coverage checklist

**Vitest (unit):**
- [ ] Each exported function has at least one test
- [ ] Edge cases tested (empty input, null, undefined)
- [ ] Elgg hook interactions tested (register, trigger, return values)
- [ ] Ajax calls tested (action name, parameters, error handling)
- [ ] DOM manipulation tested (element creation, event binding, visibility)
- [ ] i18n tested (translation keys used correctly)

**Playwright (behavioral):**
- [ ] Every CSS state class that JS toggles is tested (see Phase 5b checklist)
- [ ] Every AJAX action: pending → success → error
- [ ] Every toggle/show-hide: initial state, after click, after reset
- [ ] File upload flows: progress, success, error, removal
- [ ] Permission-gated UI: guest vs authenticated
- [ ] System messages verified for all action outcomes
