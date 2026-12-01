import unittest

from lohany.fakan_kevitra import VALINY_TSY_AZO_ANTOKA, valiny_azo_antoka


class ValinyAzoAntokaTest(unittest.TestCase):
    def test_returns_matching_knowledge(self):
        result = valiny_azo_antoka(["valiny marina", "valiny hafa"], [0.8, 0.1], 0.35)

        self.assertEqual(result, "valiny marina")

    def test_returns_fallback_when_similarity_is_low(self):
        result = valiny_azo_antoka(["valiny tsy mifanaraka"], [0.2], 0.35)

        self.assertEqual(result, VALINY_TSY_AZO_ANTOKA)

    def test_returns_the_best_matching_knowledge(self):
        result = valiny_azo_antoka(["valiny voalohany", "valiny tsara indrindra"], [0.6, 0.9], 0.35)

        self.assertEqual(result, "valiny tsara indrindra")


if __name__ == "__main__":
    unittest.main()