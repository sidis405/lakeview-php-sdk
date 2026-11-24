---
paths:
    - 'src/**'
    - 'tests/**'
---

# Domain language

## Wire names come from the spec

Lakeview owns the vocabulary. A DTO property, request parameter or method name is the camelCase of the field or operation in `openapi/v1.json`, never a synonym. API words belong in lakeview's openapi spec first.

## Domain names come from lakeview's glossary

Every domain name a change introduces (class, property, method, variable, test name, comment or Boost skill prose) is a term in lakeview's `GLOSSARY.md`, and none is on a term's Avoid list: Daily Row, not daily stat; API Token, not API key; Team, not account; Maker, not owner. A wire name the spec fixes (`api_key`, `not_matching_fields`) stays as the spec spells it, and the prose around it uses the glossary term. When a name is missing, see `docs/agents/domain.md`: the term goes into lakeview's glossary first, or the name becomes an existing term.

## One name per thing

A thing has one name in every file. A parameter that carries a restream destination's id is `$restreamDestinationId` in the request, the resource and the test, not `$destinationId` in one and `$id` in another.
