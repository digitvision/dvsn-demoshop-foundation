# 1.0.0

- initial release

# 1.0.1

- disabled shopware services within settings
- removed every app for every disabled setting

# 1.0.2

- added regenerateSeoUrls method to base service

# 1.0.3

- fixed regenerateSeoUrls method within base service

# 2.0.0

- rebuilt the services behind BaseService, OrderService and VariantService; their methods stay as they were
- random picks follow mt_srand() of the seed script
- getRandomProducts() returns the asked number of products the customer can buy, all of them when the sales channel shows fewer
- createRandomOrder() throws on every error and on an unknown customer instead of returning null
- random orders are placed on the german domain, with german positions
- createProduct() gets a picture row of its own as cover
- createPromotion() takes the kind of the discount
- createSalesChannel() gives the new sales channel the german snippets of its language
- the installation leaves every flow as it was and stops on every error
- the login page of the administration keeps the loading screen and the start values of shopware
- removed the test routes and the setting "activate plugin"

# 3.0.0

- the administration of a demo shop is locked on the server, not only in the interface: extensions are managed only by
  the deployment, plugins, apps, integrations, webhooks and settings are no data of the admin API, and the routes of the
  shopware account, updates, feature flags, services, usage data, integrations and MCP answer 403
- settings pages save everything but mail transport, shopware account, updates, usage data, first run wizard, services
  and shop ID of the apps
- the login "admin" keeps its login name, password, email address and access, also through imports
- the administration offers no install link on extensions and closes the webhooks page
- tests/run.sh shop builds only the throwaway shop

# 3.0.1

- the start page elements are written only by seed scripts
- media uploads by URL check the address again, which the development environment of the demo shops stops
- notices to all users of the administration are refused

# 3.0.2

- the security plugin of shopware stays as it is: its card offers neither configuration nor menu, its tile is greyed
  out, its pages stay empty, and its fixes can be switched neither on the page nor through the admin API
