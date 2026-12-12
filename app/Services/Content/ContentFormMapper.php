
<?php

class ContentFormMapper
{
    public function __construct(
        private ContentFormPayloadBuilder $payloadBuilder,
        private ContentMetaMapper $metaMapper
    ) {
    }

    public function buildPayload(
        array $schema,
        array $existing,
        array $post,
        array $files
    ): array {
        $payload = $this->payloadBuilder->build(
            $schema,
            $existing,
            $post,
            $files
        );

        $this->metaMapper->map(
            $schema,
            $payload,
            $post,
            $files
        );

        return $payload;
    }
}
