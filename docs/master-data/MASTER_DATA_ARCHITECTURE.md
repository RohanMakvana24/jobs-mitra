# Master data architecture

Laravel manages the existing Phase 02 reference tables. Phase 06 adds editable metadata incrementally. Keep historical foreign keys intact when a record is archived.

The catalog covers departments, organizations, job categories, qualifications, specializations, qualification aliases, reservation categories, states, districts, employment types and examination types. Relationships remain in the existing schema. Department, category and reservation hierarchies reject cycles. The baseline includes a reviewed subset of the [Revenue Department collectorate directory](https://revenuedepartment.gujarat.gov.in/collectorate).
