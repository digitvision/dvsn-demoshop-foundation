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
