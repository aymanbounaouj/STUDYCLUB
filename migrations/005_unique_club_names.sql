-- Quiesce writers and run the club-name preflight before executing this statement.
-- The hex pattern is [\p{Z}\x{0009}-\x{000D}\x{0085}]+ (Unicode White_Space).
-- Preserve original names. Duplicate groups make this ALTER fail without a rename.
ALTER TABLE clubs
  ADD COLUMN normalized_name VARCHAR(100) CHARACTER SET utf8mb4 COLLATE uca1400_nopad_as_ci
    GENERATED ALWAYS AS (
      TRIM(REGEXP_REPLACE(CONVERT(nom_club USING utf8mb4) COLLATE utf8mb4_bin,
        CONVERT(0x5b5c707b5a7d5c787b303030397d2d5c787b303030447d5c787b303038357d5d2b USING utf8mb4), ' '))
    ) PERSISTENT,
  ADD UNIQUE KEY uq_clubs_normalized_name (normalized_name);
