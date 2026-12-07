# Publish SWS

1. Confirm the tested runtime, update release metadata and check the applicable upgrade guide.
2. Stage the distribution and generate `publication/DISTRIBUTION-SHA256SUMS` from the exact staged Git archive. Exclude the manifest itself. Commit the release source.
3. Build the Composer distribution, upgrade bundle and checksums from that commit with `python3 scripts/build_composer_release.py --output /path/outside/repository`.
4. Publish the release branch for review and verify the archives. Create the tag `vVERSION` on the tested release commit and use the matching bundles in the GitHub release.
