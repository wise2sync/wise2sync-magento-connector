<?php

namespace CreationLabs\WiseXmlImport\Console\Categories;

use Magento\Framework\App\State;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Magento\Framework\Registry;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory;


class Clear extends Command
{
    private CategoryCollectionFactory $categoryCollectionFactory;
    private CategoryResource $categoryResource;
    private State $appState;
    private Registry $registry;
    private UrlRewriteCollectionFactory $urlRewriteCollectionFactory;

    public function __construct(
        CategoryCollectionFactory $categoryCollectionFactory,
        CategoryResource $categoryResource,
        State $appState,
        Registry $registry,
        UrlRewriteCollectionFactory $urlRewriteCollectionFactory,
) {
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->categoryResource = $categoryResource;
        $this->appState = $appState;
        $this->registry = $registry;
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;

        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('wise:category:clear');
        $this->setDescription('Remove all categories except the root (ID 1 and ID 2) - use with caution and only in dev environment!');
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $helper = $this->getHelper('question');

        $confirmDelete = new ConfirmationQuestion(
            '<question>Are you sure you want to DELETE ALL CATEGORIES except (ID 1 and ID 2)? (y/N): </question>',
            false
        );

        if (!$helper->ask($input, $output, $confirmDelete)) {
            $output->writeln('<comment>Aborted. No categories were deleted.</comment>');
            return Command::SUCCESS;
        }

        try {
            $this->appState->setAreaCode('adminhtml');
            $this->registry->register('isSecureArea', true);
        } catch (\Exception $e) {
            // already set
        }

        $output->writeln('<info>Removing all categories except ID 1 and 2 ...</info>');

        $collection = $this->categoryCollectionFactory
            ->create()
            ->addAttributeToSelect('*')
            ->addFieldToFilter('entity_id', ['nin' => [1, 2]]);

        $count = 0;
        foreach ($collection as $category) {
            $categoryId = $category->getId();
            $categoryName = $category->getName();

            $this->categoryResource->delete($category);
            $output->writeln("Deleted category ID {$categoryId} - {$categoryName}");

            // Remove leftover URL rewrites for this category
            $urlRewriteCollection = $this->urlRewriteCollectionFactory->create()
                ->addFieldToFilter('entity_type', 'category')
                ->addFieldToFilter('entity_id', $categoryId);

            foreach ($urlRewriteCollection as $urlRewrite) {
                $urlRewrite->delete();
            }

            $count++;
        }

        $this->registry->unregister('isSecureArea');

        $output->writeln("<info>Done. Deleted $count categories.</info>");

        return 0;
    }

}
