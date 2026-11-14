---
paths:
    - 'src/**'
    - 'tests/**'
---

# Domain language

## Wire names come from the spec

Lakeview owns the vocabulary. A DTO property, request parameter or method name is the camelCase of the field or operation in `openapi/v1.json`, never a synonym. A word the spec does not have belongs in lakeview-contract first.
