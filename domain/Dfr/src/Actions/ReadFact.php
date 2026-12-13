<?php

declare(strict_types=1);

namespace Domain\Dfr\Actions;

use Domain\Dfr\Data\Fact;
use Domain\Dfr\ValueObjects\FactsRoot;

/**
 * Reads one shared fact by its name.
 */
class ReadFact
{
    public function __construct(
        private FactsRoot $root,
        private ValidSlug $validSlug,
        private SplitFrontmatter $splitFrontmatter,
        private ParseYaml $parseYaml,
        private FirstHeading $firstHeading,
    ) {}

    public function __invoke(string $name): ?Fact
    {
        $path = $this->root->file($name);

        if (! ($this->validSlug)($name) || ! is_file($path)) {
            return null;
        }

        $content = (string) file_get_contents($path);
        $frontmatter = ($this->splitFrontmatter)($content)->frontmatter;
        // A fact with frontmatter that is not valid gets no tags, so it matches no thing until the frontmatter is fixed.
        $values = $frontmatter === null ? [] : (($this->parseYaml)($frontmatter)->values ?? []);
        $tags = array_values(array_filter((array) ($values['tags'] ?? []), is_string(...)));

        return new Fact($name, $path, $tags, ($this->firstHeading)($content));
    }
}
