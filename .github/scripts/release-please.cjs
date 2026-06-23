'use strict';

const {GitHub, Manifest} = require('release-please');

async function main() {
  const [owner, repo] = process.env.GITHUB_REPOSITORY.split('/');
  const token = process.env.GITHUB_TOKEN;
  const apiUrl = 'http://host.docker.internal:3000/api/v1';
  const branch = 'master';

  const github = await GitHub.create({owner, repo, token, apiUrl});

  const manifest = await Manifest.fromManifest(
    github,
    branch,
    'release-please-config.json',
    '.release-please-manifest.json'
  );

  const prs = await manifest.createPullRequests();
  console.log('PRs created/updated:', prs.filter(Boolean).length);

  const releases = await manifest.createReleases();
  console.log('Releases created:', releases.filter(Boolean).length);
}

main().catch(err => {
  console.error(err);
  process.exit(1);
});
