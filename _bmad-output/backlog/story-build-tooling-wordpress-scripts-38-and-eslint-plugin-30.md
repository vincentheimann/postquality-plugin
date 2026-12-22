---
id: 186
type: story
title: "The build tooling moves to @wordpress/scripts 38 and @wordpress/eslint-plugin 30"
parent: none
covers: [O9]
after: []
assignee: ""
refined: false
hitl: false
risk: low
estimate: ""
---

# The build tooling moves to @wordpress/scripts 38 and @wordpress/eslint-plugin 30

## Description

Filed by `/lcm` on 2026-12-22. The registry's latest `@wordpress/scripts` is 38.0.1 (Node `^22.22.2 || ^24.15.0 || >=26`, met by Node 22.23.4 here and 22.24.0 in CI); the repo is on 37.1.0. `@wordpress/eslint-plugin` is at 30.0.1 (Node >=22.13) against 28.1.0 in use. This chore moves both, keeping chore 103's tested combination in mind (`@babel/core` 7, `@wordpress/babel-preset-default` 8.55.0, Jest 30.5.0, `typescript` ~6.0.3, `react` 18.3.1 held at WordPress 6.6's), and shows the built admin app is unchanged in behaviour. Precedent: `chore-build-tooling-current-majors.md` (chore 103). `npm audit --omit=dev` reports 0 vulnerabilities, so this is not a security fix.

## Acceptance Criteria

1. **The build and checks pass on the new majors**
   **Given** `package.json` with the two packages moved
   **When** `npm ci`, the build, lint and the Jest suite run
   **Then** all pass, and the built admin app's output differs from the previous build only by what the tooling's own change explains
2. **The record is updated**
   **Given** `memory/lifecycle.md`
   **When** the chore ships
   **Then** its Build row names the new versions

## References

- source — `npm view @wordpress/scripts dist-tags.latest engines` (read 2026-12-22)
- record — `memory/lifecycle.md`, the "Build" row
