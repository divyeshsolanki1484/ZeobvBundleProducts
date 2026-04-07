Shopware.Component.override('sw-product-detail', {
    methods: {
        onSave() {
            Shopware.Utils.EventBus.emit('save-product-bundle-connections');

            const savePromise = this.$super('onSave');

            savePromise.then(() => {
                Shopware.Utils.EventBus.emit('update-bundle-fields-all-languages');
            });

            return savePromise;
        },

        async onDuplicateFinish(duplicate) {
            const sourceProductId = this.product.id
            
            if (sourceProductId) {
                Shopware.Utils.EventBus.emit('save-product-bundle-connections')
                await new Promise(resolve => setTimeout(resolve, 3000))
                await this.copyBundleConnections(sourceProductId, duplicate.id)
            }
            
            this.$super('onDuplicateFinish', duplicate)
        },
        
        async copyBundleConnections(sourceProductId, targetProductId) {
            if (!sourceProductId || !targetProductId) {
                return
            }
            
            const repository = this.repositoryFactory.create('zeobv_product_bundle_connection')
            const criteria = new Shopware.Data.Criteria()
            criteria.addFilter(Shopware.Data.Criteria.equals('bundleProductId', sourceProductId))

            const connections = await repository.search(criteria, Shopware.Context.api)
            
            if (connections.length === 0) {
                return
            }

            for (const connection of connections) {
                const newConnection = repository.create(Shopware.Context.api)
                newConnection.bundleProductId = targetProductId
                newConnection.productId = connection.productId
                newConnection.quantity = connection.quantity
                newConnection.position = connection.position
                newConnection.modifiable = connection.modifiable
                newConnection.optional = connection.optional
                newConnection.comment = connection.comment
                await repository.save(newConnection, Shopware.Context.api)
            }
        },
    }
})
