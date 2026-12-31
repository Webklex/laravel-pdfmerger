<?php

namespace Webklex\PDFMerger\Test;

use Webklex\PDFMerger\PDFMerger;
use Webklex\PDFMerger\Test\Support\Pdf;

class DuplexMergeTest extends TestCase
{
    private function merger(): PDFMerger
    {
        return $this->app->make('PDFMerger')->init();
    }

    public function test_every_document_starts_on_an_odd_page(): void
    {
        // Each document uses its own page height, so blank pages can be located.
        $merger = $this->merger()
            ->addPDF($this->fixture('one.pdf', Pdf::make([[100, 110]])))
            ->addPDF($this->fixture('two.pdf', Pdf::make([[100, 120], [100, 120]])))
            ->addPDF($this->fixture('three.pdf', Pdf::make([[100, 130], [100, 130], [100, 130]])));
        $merger->duplexMerge();

        $this->assertSame([
            [100.0, 110.0], [100.0, 110.0],
            [100.0, 120.0], [100.0, 120.0],
            [100.0, 130.0], [100.0, 130.0], [100.0, 130.0], [100.0, 130.0],
        ], Pdf::pageSizes($merger->output()));
    }

    public function test_selected_pages_are_padded_too(): void
    {
        $merger = $this->merger()
            ->addPDF($this->fixture('three.pdf', Pdf::pages(3)), [1, 3])
            ->addPDF($this->fixture('one.pdf', Pdf::pages(1)), [1]);
        $merger->duplexMerge();

        $this->assertCount(4, Pdf::pageSizes($merger->output()));
    }

    public function test_the_blank_page_keeps_the_format_of_the_last_page(): void
    {
        $merger = $this->merger()
            ->addPDF($this->fixture('landscape.pdf', Pdf::make([[297, 210]])))
            ->addPDF($this->fixture('portrait.pdf', Pdf::make([[210, 297]])));
        $merger->duplexMerge(null);

        $this->assertSame(
            [[297.0, 210.0], [297.0, 210.0], [210.0, 297.0], [210.0, 297.0]],
            Pdf::pageSizes($merger->output())
        );
    }
}
