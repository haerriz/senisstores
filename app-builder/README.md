# Seni’s Stores Adobe App Builder

The private `senisstores/storefront-status` action checks the Seni’s Stores home page and Magento sitemap over HTTPS. Each check reports the response status, time to receive and release the response, and any unexpected status or media type. The action uses two fixed public URLs, refuses to follow redirects, and gives each request seven seconds. It checks endpoint availability and the response type. Indexing, sitemap contents, and checkout are outside its scope.

## Local verification

With Node.js 24, run these commands from this directory.

```sh
node --test
node -e "require('./actions/storefront-status').main().then(result => { console.log(JSON.stringify(result, null, 2)); process.exitCode = result.healthy ? 0 : 1 })"
```

## GitHub Actions

The **Seni’s Stores storefront health** workflow runs daily at 08:47 India Standard Time. Repository collaborators with write access can also run it manually from the Actions tab on `master`. The workflow runs the unit tests and checks both live URLs, then fails if either check fails. Its public logs include the URLs, response statuses, timings, and failure reasons.

## Adobe I/O Runtime

Deployment requires an Adobe organization with App Builder access and an I/O Runtime workspace. Download the intended workspace configuration from Adobe Developer Console to a private location outside the repository. From this directory, use the Adobe I/O CLI to select the workspace, build, deploy, and invoke the private action.

```sh
aio login
aio app use /path/to/workspace-config.json
aio where
aio app build --no-web-assets
aio app deploy --no-web-assets
aio runtime action invoke senisstores/storefront-status --result
```

Verify the intended Adobe organization, project, and workspace before deployment. Keep the downloaded workspace configuration and any generated `.env` and `.aio` files out of Git. The action runs in Adobe I/O Runtime separately from Magento and requires no Magento credentials. [Adobe configuration and deployment guide](https://developer.adobe.com/app-builder/docs/guides/app_builder_guides/deployment/deployment)
