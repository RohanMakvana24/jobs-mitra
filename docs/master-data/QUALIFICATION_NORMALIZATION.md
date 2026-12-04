# Qualification normalization

Qualification aliases point to a canonical qualification. The Laravel normalizer uses Unicode NFKC, lowercase, and removes punctuation and spacing while retaining letters, marks and numbers. Normalized spelling is used for lookup and duplicate prevention. An alias does not establish equivalence for eligibility.
